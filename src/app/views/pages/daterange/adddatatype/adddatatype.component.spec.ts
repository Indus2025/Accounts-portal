import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AdddatatypeComponent } from './adddatatype.component';

describe('AdddatatypeComponent', () => {
  let component: AdddatatypeComponent;
  let fixture: ComponentFixture<AdddatatypeComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AdddatatypeComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AdddatatypeComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
