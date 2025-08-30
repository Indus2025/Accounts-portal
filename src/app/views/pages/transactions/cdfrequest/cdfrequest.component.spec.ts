import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CdfrequestComponent } from './cdfrequest.component';

describe('CdfrequestComponent', () => {
  let component: CdfrequestComponent;
  let fixture: ComponentFixture<CdfrequestComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ CdfrequestComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(CdfrequestComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
