import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AttachdocComponent } from './attachdoc.component';

describe('AttachdocComponent', () => {
  let component: AttachdocComponent;
  let fixture: ComponentFixture<AttachdocComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AttachdocComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AttachdocComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
